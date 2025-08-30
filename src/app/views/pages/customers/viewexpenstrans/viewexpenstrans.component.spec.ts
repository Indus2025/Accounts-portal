import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ViewexpenstransComponent } from './viewexpenstrans.component';

describe('ViewexpenstransComponent', () => {
  let component: ViewexpenstransComponent;
  let fixture: ComponentFixture<ViewexpenstransComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ViewexpenstransComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ViewexpenstransComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
