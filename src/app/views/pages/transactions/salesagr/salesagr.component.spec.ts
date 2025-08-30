import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SalesagrComponent } from './salesagr.component';

describe('SalesagrComponent', () => {
  let component: SalesagrComponent;
  let fixture: ComponentFixture<SalesagrComponent>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      declarations: [ SalesagrComponent ]
    })
    .compileComponents();
  });

  beforeEach(() => {
    fixture = TestBed.createComponent(SalesagrComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
