import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ViewlistingreportComponent } from './viewlistingreport.component';

describe('ViewlistingreportComponent', () => {
  let component: ViewlistingreportComponent;
  let fixture: ComponentFixture<ViewlistingreportComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ ViewlistingreportComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(ViewlistingreportComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
